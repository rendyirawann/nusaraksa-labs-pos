import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/motion.dart';
import '../../../core/widgets/searchable_picker_sheet.dart';
import '../../../core/widgets/skeletons.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../catalog/domain/catalog.dart';
import '../../shift/data/shift_repository.dart';
import '../../shift/presentation/shift_forms.dart';
import 'cart_controller.dart';
import 'cart_screen.dart';
import 'product_options_sheet.dart';

/// Layar kasir. [cartKey] 0 = pesanan baru; selain itu id pesanan yang
/// sedang ditambah itemnya.
class PosScreen extends ConsumerStatefulWidget {
  const PosScreen({super.key, this.cartKey = 0, this.title});

  final int cartKey;
  final String? title;

  @override
  ConsumerState<PosScreen> createState() => _PosScreenState();
}

class _PosScreenState extends ConsumerState<PosScreen> {
  final _search = TextEditingController();
  int? _categoryId;

  bool get _appending => widget.cartKey != 0;

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  List<Product> _filter(List<Product> all) {
    final q = _search.text.trim().toLowerCase();
    return all.where((p) {
      if (_categoryId != null && p.categoryId != _categoryId) return false;
      if (q.isEmpty) return true;
      return p.name.toLowerCase().contains(q) || (p.sku ?? '').toLowerCase().contains(q);
    }).toList();
  }

  Future<void> _refresh() async {
    ref.invalidate(categoriesProvider);
    ref.invalidate(currentShiftProvider);
    ref.invalidate(productsProvider);
    await ref.read(productsProvider.future);
  }

  void _openCart() {
    final path = _appending ? '/pesanan/${widget.cartKey}/keranjang' : '/keranjang';
    context.push(path);
  }

  Future<void> _pickCategory(List<Category> categories) async {
    final selected = categories.where((c) => c.id == _categoryId).firstOrNull;
    final result = await SearchablePickerSheet.show<Category>(
      context,
      title: 'Pilih kategori',
      items: categories,
      labelOf: (c) => c.name,
      subtitleOf: (c) => '${c.productsCount} produk',
      selected: selected,
      clearLabel: 'Semua kategori',
      searchHint: 'Cari kategori',
    );
    if (result != null) setState(() => _categoryId = result.value?.id);
  }

  @override
  Widget build(BuildContext context) {
    final products = ref.watch(productsProvider);
    final categories = ref.watch(categoriesProvider).valueOrNull ?? const <Category>[];
    final wide = MediaQuery.sizeOf(context).width >= 900;

    final catalog = Column(
      children: [
        if (!_appending) const _ShiftNotice(),
        Padding(
          padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.sm),
          child: TextField(
            controller: _search,
            onChanged: (_) => setState(() {}),
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              hintText: 'Cari produk atau SKU',
              prefixIcon: const Icon(Icons.search_rounded),
              suffixIcon: _search.text.isEmpty
                  ? null
                  : IconButton(
                      tooltip: 'Hapus pencarian',
                      icon: const Icon(Icons.close_rounded),
                      onPressed: () => setState(_search.clear),
                    ),
            ),
          ),
        ),
        _CategoryChips(
          categories: categories,
          selectedId: _categoryId,
          onSelected: (id) => setState(() => _categoryId = id),
          onOpenPicker: () => _pickCategory(categories),
        ),
        Expanded(
          child: products.when(
            loading: () => const GridSkeleton(),
            error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(productsProvider)),
            data: (all) {
              final list = _filter(all);
              return RefreshIndicator(
                onRefresh: _refresh,
                child: list.isEmpty
                    ? LayoutBuilder(
                        builder: (context, c) => SingleChildScrollView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          child: SizedBox(
                            height: c.maxHeight,
                            child: const EmptyState(
                              icon: Icons.search_off_rounded,
                              title: 'Produk tidak ditemukan',
                              message: 'Coba kata kunci atau kategori lain.',
                            ),
                          ),
                        ),
                      )
                    : _ProductGrid(products: list, cartKey: widget.cartKey),
              );
            },
          ),
        ),
      ],
    );

    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title ?? 'Kasir'),
        automaticallyImplyLeading: _appending,
        actions: [
          IconButton(
            tooltip: 'Muat ulang produk',
            onPressed: _refresh,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: wide
          ? Row(
              children: [
                Expanded(child: catalog),
                const VerticalDivider(width: 1),
                SizedBox(
                  width: 400,
                  child: ColoredBox(
                    color: AppColors.surface,
                    child: CartView(cartKey: widget.cartKey, embedded: true),
                  ),
                ),
              ],
            )
          : catalog,
      bottomNavigationBar: wide ? null : _CartBar(cartKey: widget.cartKey, onOpen: _openCart),
    );
  }
}

class _ShiftNotice extends ConsumerWidget {
  const _ShiftNotice();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    if (!ref.watch(requiresShiftProvider)) return const SizedBox.shrink();
    final shift = ref.watch(currentShiftProvider);
    if (shift.isLoading || shift.hasError || shift.valueOrNull != null) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, 0),
      child: NoticeBanner(
        icon: Icons.point_of_sale_rounded,
        title: 'Shift belum dibuka',
        message: 'Buka shift dulu sebelum menerima pesanan.',
        action: TextButton(onPressed: () => showOpenShiftSheet(context), child: const Text('Buka')),
      ),
    );
  }
}

class _CategoryChips extends StatelessWidget {
  const _CategoryChips({
    required this.categories,
    required this.selectedId,
    required this.onSelected,
    required this.onOpenPicker,
  });

  final List<Category> categories;
  final int? selectedId;
  final ValueChanged<int?> onSelected;
  final VoidCallback onOpenPicker;

  @override
  Widget build(BuildContext context) {
    Widget chip(String label, int? id) => Padding(
          padding: const EdgeInsets.only(right: AppSpacing.sm),
          child: ChoiceChip(
            label: Text(label),
            selected: selectedId == id,
            onSelected: (_) => onSelected(id),
          ),
        );
    return SizedBox(
      height: 52,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg, vertical: 4),
        children: [
          Padding(
            padding: const EdgeInsets.only(right: AppSpacing.sm),
            child: IconButton(
              tooltip: 'Cari kategori',
              onPressed: categories.isEmpty ? null : onOpenPicker,
              style: IconButton.styleFrom(
                backgroundColor: AppColors.surface,
                side: const BorderSide(color: AppColors.line),
              ),
              icon: const Icon(Icons.tune_rounded, size: 20),
            ),
          ),
          chip('Semua', null),
          for (final c in categories) chip(c.name, c.id),
        ],
      ),
    );
  }
}

class _ProductGrid extends StatelessWidget {
  const _ProductGrid({required this.products, required this.cartKey});

  final List<Product> products;
  final int cartKey;

  @override
  Widget build(BuildContext context) {
    final scale = MediaQuery.textScalerOf(context).scale(14) / 14;
    final grid = GridView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.xs, AppSpacing.lg, AppSpacing.xxl),
      gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(
        maxCrossAxisExtent: 200,
        mainAxisExtent: 104 * scale.clamp(1.0, 1.4),
        mainAxisSpacing: AppSpacing.md,
        crossAxisSpacing: AppSpacing.md,
      ),
      itemCount: products.length,
      itemBuilder: (context, i) => _ProductCard(product: products[i], cartKey: cartKey),
    );
    if (reduceMotion(context)) return grid;
    // Satu animasi halus saat grid muncul.
    return grid.animate().fadeIn(duration: 180.ms).moveY(begin: 6, end: 0, duration: 180.ms);
  }
}

class _ProductCard extends ConsumerStatefulWidget {
  const _ProductCard({required this.product, required this.cartKey});

  final Product product;
  final int cartKey;

  @override
  ConsumerState<_ProductCard> createState() => _ProductCardState();
}

class _ProductCardState extends ConsumerState<_ProductCard> {
  bool _pulse = false;

  Future<void> _add({bool forceOptions = false}) async {
    final p = widget.product;
    if (!p.canSell) return;
    if (p.addons.isNotEmpty || forceOptions) {
      await showProductOptionsSheet(context, product: p, cartKey: widget.cartKey);
      return;
    }
    ref.read(cartProvider(widget.cartKey).notifier).add(p);
    // Umpan balik singkat (≤ 200 ms).
    setState(() => _pulse = true);
    await Future<void>.delayed(const Duration(milliseconds: 120));
    if (mounted) setState(() => _pulse = false);
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final p = widget.product;
    final qty = ref.watch(cartProvider(widget.cartKey).select((s) => s.quantityOf(p.id)));
    final disabled = !p.canSell;

    return AnimatedScale(
      scale: _pulse ? 0.96 : 1,
      duration: motion(context, 120),
      curve: Curves.easeOut,
      child: Semantics(
        button: true,
        enabled: !disabled,
        label: '${p.name}, ${rupiah(p.price)}${disabled ? ', ${p.unavailableLabel}' : ''}'
            '${qty > 0 ? ', $qty di keranjang' : ''}',
        excludeSemantics: true,
        child: Material(
          color: disabled ? AppColors.surfaceAlt : AppColors.surface,
          shape: RoundedRectangleBorder(
            borderRadius: AppRadius.card,
            side: BorderSide(color: qty > 0 ? AppColors.primary : AppColors.line, width: qty > 0 ? 1.5 : 1),
          ),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: disabled ? null : _add,
            onLongPress: disabled ? null : () => _add(forceOptions: true),
            child: Padding(
              padding: const EdgeInsets.all(AppSpacing.md),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(
                          p.name,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: t.titleSmall?.copyWith(color: disabled ? AppColors.muted : AppColors.ink),
                        ),
                      ),
                      if (qty > 0) ...[
                        const SizedBox(width: AppSpacing.xs),
                        _CountBadge(qty),
                      ],
                    ],
                  ),
                  const Spacer(),
                  Row(
                    children: [
                      Expanded(
                        child: disabled
                            ? Text(p.unavailableLabel, style: t.labelMedium?.copyWith(color: AppColors.danger))
                            : MoneyText(p.price, size: 14, color: AppColors.primaryDark),
                      ),
                      if (p.addons.isNotEmpty && !disabled)
                        const Icon(Icons.tune_rounded, size: 16, color: AppColors.muted),
                    ],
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

/// Lencana jumlah — satu-satunya tempat kunyit dipakai di kasir.
class _CountBadge extends StatelessWidget {
  const _CountBadge(this.count);

  final int count;

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: const BoxConstraints(minWidth: 24),
      height: 24,
      padding: const EdgeInsets.symmetric(horizontal: 6),
      alignment: Alignment.center,
      decoration: const BoxDecoration(color: AppColors.accent, borderRadius: AppRadius.pill),
      child: Text('$count', style: AppTheme.money(size: 12, color: AppColors.ink)),
    );
  }
}

class _CartBar extends ConsumerWidget {
  const _CartBar({required this.cartKey, required this.onOpen});

  final int cartKey;
  final VoidCallback onOpen;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final cart = ref.watch(cartProvider(cartKey));
    if (cart.isEmpty) return const SizedBox.shrink();
    final t = Theme.of(context).textTheme;
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.md),
        child: Material(
          color: AppColors.primary,
          borderRadius: AppRadius.field,
          child: InkWell(
            borderRadius: AppRadius.field,
            onTap: onOpen,
            child: Container(
              constraints: const BoxConstraints(minHeight: 56),
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg, vertical: AppSpacing.sm),
              child: Row(
                children: [
                  Container(
                    constraints: const BoxConstraints(minWidth: 28),
                    height: 28,
                    padding: const EdgeInsets.symmetric(horizontal: 8),
                    alignment: Alignment.center,
                    decoration: const BoxDecoration(color: AppColors.accent, borderRadius: AppRadius.pill),
                    child: Text('${cart.itemCount}', style: AppTheme.money(size: 13, color: AppColors.ink)),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Text(
                      '${cart.itemCount} item · ${rupiah(cart.subtotal)}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.money(size: 15, color: Colors.white),
                    ),
                  ),
                  Text(cartKey == 0 ? 'Lihat pesanan' : 'Lihat tambahan',
                      style: t.labelLarge?.copyWith(color: Colors.white)),
                  const SizedBox(width: AppSpacing.xs),
                  const Icon(Icons.chevron_right_rounded, color: Colors.white),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
